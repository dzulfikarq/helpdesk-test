export type Role = 'user' | 'agent' | 'admin'
export type TicketStatus = 'open' | 'in_progress' | 'resolved' | 'closed'
export type TicketPriority = 'low' | 'medium' | 'high'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  created_at: string
}

export interface UserSummary {
  id: number
  name: string
  role: Role
}

export interface Comment {
  id: number
  body: string
  author: UserSummary | null
  created_at: string
}

export interface Attachment {
  id: number
  original_name: string
  mime_type: string
  size: number
  uploader: UserSummary | null
  created_at: string
}

export interface Ticket {
  id: number
  title: string
  description: string
  status: TicketStatus
  priority: TicketPriority
  reporter: UserSummary | null
  assignee: UserSummary | null
  comments_count?: number
  comments?: Comment[]
  attachments_count?: number
  attachments?: Attachment[]
  created_at: string
  updated_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
}

export interface Resource<T> {
  data: T
}

/** Error body returned by the API: `{ message, errors: { field: [..] } }`. */
export interface ApiErrorBody {
  message: string
  errors?: Record<string, string[]>
}
